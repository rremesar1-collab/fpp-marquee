<?php
/*
 * Marquee plugin API, all under /api/plugin/fpp-marquee/
 *   GET  status      - is the names script running, which website, the last log lines
 *   POST connect     - {"code": "MQ1-..."}: save the website address and private key, start the script
 *   POST disconnect  - stop the script and forget the website
 *   POST restart     - restart the script
 *   POST test        - {"text": "TEST"}: show a name on your screens now
 *   POST timing      - {"own_start": 12, "own_end": 19}: the quiet part of the show's own break audio
 *   POST forget      - delete the saved spoken names and mixed break music now (they have kids' names in them)
 *   POST restore     - put the names break playlist back the way it was before Marquee changed it
 */

function getEndpointsfppmarquee()
{
	return array(
		array('method' => 'GET', 'endpoint' => 'status', 'callback' => 'fppMarqueeStatus'),
		array('method' => 'POST', 'endpoint' => 'connect', 'callback' => 'fppMarqueeConnect'),
		array('method' => 'POST', 'endpoint' => 'disconnect', 'callback' => 'fppMarqueeDisconnect'),
		array('method' => 'POST', 'endpoint' => 'restart', 'callback' => 'fppMarqueeRestart'),
		array('method' => 'POST', 'endpoint' => 'test', 'callback' => 'fppMarqueeTest'),
		array('method' => 'POST', 'endpoint' => 'timing', 'callback' => 'fppMarqueeTiming'),
		array('method' => 'POST', 'endpoint' => 'forget', 'callback' => 'fppMarqueeForget'),
		array('method' => 'POST', 'endpoint' => 'restore', 'callback' => 'fppMarqueeRestore'),
	);
}

function fppMarqueePaths()
{
	global $settings;
	$media = isset($settings['mediaDirectory']) ? $settings['mediaDirectory'] : '/home/fpp/media';
	$logs = isset($settings['logDirectory']) ? $settings['logDirectory'] : $media . '/logs';
	$data = $media . '/plugindata/fpp-marquee';
	return array(
		'plugin' => __DIR__,
		'data' => $data,
		'conf' => $data . '/marquee_names.json',
		'log' => $logs . '/plugin-fpp-marquee.log',
		'byhand' => $media . '/scripts/marquee_names.py',
		'media' => $media,
	);
}

function fppMarqueeRun($args, $timeout = 20)
{
	$p = fppMarqueePaths();
	$cmd = 'timeout ' . (int) $timeout . ' ' . escapeshellarg($p['plugin'] . '/scripts/marquee.sh') . ' ' . $args . ' 2>&1';
	return trim((string) shell_exec($cmd));
}

function fppMarqueeBody()
{
	$b = json_decode(file_get_contents('php://input'), true);
	return is_array($b) ? $b : $_POST;
}

function fppMarqueeConf()
{
	$p = fppMarqueePaths();
	if (!is_file($p['conf'])) {
		return null;
	}
	$c = json_decode((string) @file_get_contents($p['conf']), true);
	return is_array($c) ? $c : null;
}

function fppMarqueeVersion()
{
	$p = fppMarqueePaths();
	$src = (string) @file_get_contents($p['plugin'] . '/marquee_names.py', false, null, 0, 4000);
	return preg_match('/^VERSION = "([^"]+)"/m', $src, $m) ? $m[1] : '';
}

/* GET /api/plugin/fpp-marquee/status */
function fppMarqueeStatus()
{
	$p = fppMarqueePaths();
	$conf = fppMarqueeConf();
	$state = fppMarqueeRun('status', 5);
	$lines = array();
	if (is_file($p['log'])) {
		// only the end of the file (the log can be several MB)
		$size = (int) @filesize($p['log']);
		$fh = @fopen($p['log'], 'rb');
		if ($fh) {
			$from = max(0, $size - 16384);
			fseek($fh, $from);
			$tail = (string) fread($fh, 16384);
			fclose($fh);
			$all = preg_split('/\r?\n/', $tail);
			if ($from > 0) {
				array_shift($all);   // the first line is cut in half
			}
			foreach (array_slice($all, -80) as $l) {
				if (trim($l) !== '') {
					$lines[] = rtrim($l);
				}
			}
		}
	}
	return json(array(
		'state' => preg_match('/^(running|byhand|stopped)/', $state, $m) ? $m[1] : 'stopped',
		'site' => $conf ? (string) $conf['site'] : '',
		'version' => fppMarqueeVersion(),
		'byhandFile' => is_file($p['byhand']),
		'own_start' => $conf && !empty($conf['own_start']) ? (float) $conf['own_start'] : 0,
		'own_end' => $conf && !empty($conf['own_end']) ? (float) $conf['own_end'] : 0,
		'site_own' => fppMarqueeSiteOwn(),
		'log' => $lines,
	));
}

/* The own-audio times set on the website (the names script saves what the website sent). */
function fppMarqueeSiteOwn()
{
	$p = fppMarqueePaths();
	$f = $p['data'] . '/site_own.json';
	$d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
	if (!is_array($d) || empty($d['own_start']) || empty($d['own_end'])) {
		return null;
	}
	return array('own_start' => (float) $d['own_start'], 'own_end' => (float) $d['own_end']);
}

/* POST /api/plugin/fpp-marquee/connect  {"code": "MQ1-..."} */
function fppMarqueeConnect()
{
	$p = fppMarqueePaths();
	$b = fppMarqueeBody();
	$code = trim(isset($b['code']) ? (string) $b['code'] : '');
	if (strpos($code, 'MQ1-') !== 0) {
		return json(array('ok' => false, 'message' => 'That isn’t a Marquee connection code. Copy it from your website: Marquee → Settings → Names & FPP → Connect your FPP.'));
	}
	$raw = base64_decode(strtr(substr($code, 4), '-_', '+/'), true);
	$d = $raw ? json_decode($raw, true) : null;
	$site = is_array($d) && isset($d['site']) ? trim((string) $d['site']) : '';
	$key = is_array($d) && isset($d['key']) ? trim((string) $d['key']) : '';
	if (!preg_match('#^https?://[^\s/$.?\#].[^\s]*$#i', $site) || !preg_match('/^[A-Za-z0-9]{20,100}$/', $key)) {
		return json(array('ok' => false, 'message' => 'The connection code looks cut off. Copy it again from your website.'));
	}
	if (!preg_match('#^https://#i', $site) && !preg_match('#^http://(127\.0\.0\.1|localhost)[:/]#i', $site . '/')) {
		return json(array('ok' => false, 'message' => 'Your website address starts with http://, so your private key and the kids\' names would be sent unencrypted. Turn on HTTPS (SSL) for your website, then copy a new connection code from it.'));
	}
	// Try it once, so a wrong code shows up here and not only in the log. The key goes in a header and the
	// request body, never in the web address (it would end up in the web server's logs).
	$url = rtrim($site, '/') . '/wp-admin/admin-ajax.php?action=rr_names_pull';
	$ctx = stream_context_create(array('http' => array('method' => 'POST', 'timeout' => 12, 'ignore_errors' => true,
		'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: FPP-Marquee-plugin\r\nX-Marquee-Key: " . $key . "\r\n",
		'content' => http_build_query(array('ping' => '1', 'key' => $key)))));
	$err = '';
	set_error_handler(function ($no, $str) use (&$err) { $err = $str; return true; });
	$res = file_get_contents($url, false, $ctx);
	restore_error_handler();
	$code = 0;
	if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0] . ' ', $mm)) {
		$code = (int) $mm[1];
	}
	$j = $res ? json_decode($res, true) : null;
	$checked = is_array($j) && !empty($j['success']);
	if ($code === 403 && is_array($j) && empty($j['success'])) {
		// the website answered and said no: keep the code that was saved before
		return json(array('ok' => false, 'message' => 'Your website didn\'t accept this code (it may be an old one: the code changes if the key is reset). Copy the connection code again from your website. Nothing was changed here.'));
	}
	if ($res === false && preg_match('/certificate|SSL|crypto/i', $err)) {
		return json(array('ok' => false, 'message' => 'This FPP couldn\'t check your website\'s security certificate. That usually means the FPP\'s date and time are wrong: check them in Status/Control → FPP Settings → System, then try again. Nothing was changed here.'));
	}
	if (!is_dir($p['data'])) {
		@mkdir($p['data'], 0700, true);
	}
	$old = fppMarqueeConf();
	$conf = is_array($old) ? $old : array();
	$conf['site'] = $site;
	$conf['key'] = $key;
	$tmp = $p['conf'] . '.tmp';
	if (@file_put_contents($tmp, json_encode($conf, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false || !@rename($tmp, $p['conf'])) {
		return json(array('ok' => false, 'message' => 'Couldn’t save the settings in ' . $p['data'] . '. Reinstall the plugin.'));
	}
	@chmod($p['conf'], 0600);
	fppMarqueeRun('restart');
	if ($checked) {
		return json(array('ok' => true, 'message' => 'Connected to ' . parse_url($site, PHP_URL_HOST) . '. The setup check shows on your website within a minute.'));
	}
	return json(array('ok' => true, 'warn' => true, 'message' => 'Saved, but your website didn’t answer yet' . ($res === false ? ' (check that this FPP is online and can reach ' . parse_url($site, PHP_URL_HOST) . ')' : ($code ? ' (it answered with error ' . $code . ')' : '')) . '. The script keeps trying; watch the log below.'));
}

/* POST /api/plugin/fpp-marquee/disconnect */
function fppMarqueeDisconnect()
{
	$p = fppMarqueePaths();
	fppMarqueeRun('stop');
	@unlink($p['conf']);
	return json(array('ok' => true, 'message' => 'Disconnected. Names from your website no longer go up on this FPP.'));
}

/* POST /api/plugin/fpp-marquee/restart */
function fppMarqueeRestart()
{
	if (!fppMarqueeConf()) {
		return json(array('ok' => false, 'message' => 'Paste your connection code first.'));
	}
	fppMarqueeRun('restart');
	return json(array('ok' => true, 'message' => 'Restarted.'));
}

/* POST /api/plugin/fpp-marquee/test  {"text": "TEST"} */
function fppMarqueeTest()
{
	$p = fppMarqueePaths();
	if (!fppMarqueeConf()) {
		return json(array('ok' => false, 'message' => 'Paste your connection code first.'));
	}
	$b = fppMarqueeBody();
	$text = preg_replace('/[^A-Za-z0-9 !\'\-]/', '', isset($b['text']) ? (string) $b['text'] : '');
	$text = substr(trim($text) !== '' ? trim($text) : 'MERRY CHRISTMAS!', 0, 30);
	$env = 'MARQUEE_PLUGIN=1 MARQUEE_NAMES_CONFIG=' . escapeshellarg($p['conf']) . ' MARQUEE_DATA=' . escapeshellarg($p['data']) . ' MARQUEE_LOG=' . escapeshellarg($p['log']);
	$out = trim((string) shell_exec('timeout 40 env ' . $env . ' python3 ' . escapeshellarg($p['plugin'] . '/marquee_names.py') . ' --test ' . escapeshellarg($text) . ' 2>&1'));
	$n = preg_match('/shown on (\d+) screen/', $out, $m) ? (int) $m[1] : 0;
	return json(array('ok' => $n > 0, 'message' => $n > 0 ? 'Shown on ' . $n . ' screen' . ($n > 1 ? 's' : '') . '.' : 'No screen showed it. ' . substr($out, -300)));
}

/* POST /api/plugin/fpp-marquee/timing  {"own_start": 12, "own_end": 19}  (empty = use the website's timing) */
function fppMarqueeTiming()
{
	$p = fppMarqueePaths();
	$c = fppMarqueeConf();
	if (!$c) {
		return json(array('ok' => false, 'message' => 'Paste your connection code first.'));
	}
	$b = fppMarqueeBody();
	$a = isset($b['own_start']) && '' !== trim((string) $b['own_start']) ? round((float) $b['own_start'], 2) : 0;
	$e = isset($b['own_end']) && '' !== trim((string) $b['own_end']) ? round((float) $b['own_end'], 2) : 0;
	if (($a || $e) && ($a <= 0 || $e < $a + 2.5)) {
		return json(array('ok' => false, 'message' => 'The closing has to start at least 2.5 seconds after the first name (one name needs about 3 seconds).'));
	}
	$c['own_start'] = $a;
	$c['own_end'] = $e;
	$tmp = $p['conf'] . '.tmp';
	if (@file_put_contents($tmp, json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false || !@rename($tmp, $p['conf'])) {
		return json(array('ok' => false, 'message' => 'Couldn’t save the settings in ' . $p['data'] . '. Reinstall the plugin.'));
	}
	fppMarqueeRun('restart');
	if (!$a) {
		return json(array('ok' => true, 'message' => 'Saved. Names use the timing from your website.'));
	}
	$n = max(1, (int) floor(($e - $a + 0.3) / 3.3));
	return json(array('ok' => true, 'message' => 'Saved. ' . $n . ' name' . ($n > 1 ? 's are' : ' is') . ' said between ' . $a . ' and ' . $e . ' seconds in each break.'));
}

/* The files in music that have kids' names in them (spoken names, their play copies, the mixed break music). */
function fppMarqueeNameFiles()
{
	$p = fppMarqueePaths();
	$dir = $p['media'] . '/music';
	$out = array();
	foreach (array('fpp-marquee-voice-*', 'fpp-marquee-say-*', 'fpp-marquee-names-mix-*', 'fpp-marquee-mix.part',
		'marquee-voice-*', 'marquee-say-*', 'marquee-names-mix-*') as $g) {
		foreach ((array) glob($dir . '/' . $g) as $f) {
			if (is_file($f)) {
				$out[] = $f;
			}
		}
	}
	return $out;
}

/* POST /api/plugin/fpp-marquee/forget */
function fppMarqueeForget()
{
	$n = 0;
	foreach (fppMarqueeNameFiles() as $f) {
		if (@unlink($f)) {
			$n++;
		}
	}
	return json(array('ok' => true, 'message' => $n ? 'Deleted ' . $n . ' file' . ($n > 1 ? 's' : '') . ' with spoken names in them. Names waiting on your website are downloaded again when they go up.' : 'There were no saved spoken names to delete.'));
}

/* POST /api/plugin/fpp-marquee/restore */
function fppMarqueeRestore()
{
	$out = fppMarqueeRun('restore', 30);
	$ok = strpos($out, 'restored') !== false;
	return json(array('ok' => $ok, 'message' => $ok ? 'Your names break playlist is back the way it was before Marquee changed it. Marquee won\'t change it again unless you build new break audio on your website.' : ($out !== '' ? $out : 'There\'s nothing to put back: Marquee hasn\'t changed your names break playlist.')));
}
