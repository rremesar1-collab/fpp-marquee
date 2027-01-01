#!/bin/bash
# Marquee plugin uninstall. On a reinstall or update (FPP_PLUGIN_REINSTALL=1) the settings and files stay.
# A real uninstall removes everything the plugin made: your own names break playlists go back the way they
# were, the playlists Marquee made are deleted, and so are its files in music and the website key.
: "${FPPDIR:=/opt/fpp}"
. "${FPPDIR}/scripts/common"
HERE="$(dirname "$0")"
"$HERE/marquee.sh" stop
if [ "${FPP_PLUGIN_REINSTALL:-}" = "1" ]; then
	exit 0
fi
"$HERE/marquee.sh" uninstall 2>/dev/null
rm -f "${MEDIADIR}"/music/fpp-marquee-* 2>/dev/null
rm -f "${MEDIADIR}"/music/marquee-voice-* "${MEDIADIR}"/music/marquee-say-* "${MEDIADIR}"/music/marquee-names-mix-* \
	"${MEDIADIR}"/music/marquee-break-*.wav "${MEDIADIR}"/music/.marquee-mix.part 2>/dev/null
rm -rf "${MEDIADIR}/plugindata/fpp-marquee"
rm -f "${LOGDIR:-${MEDIADIR}/logs}/plugin-fpp-marquee.log"
exit 0
