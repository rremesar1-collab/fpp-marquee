# Marquee – Your Name in Lights (FPP plugin)

**Needs a WordPress website with the free [Marquee](https://github.com/rremesar1-collab/marquee) plugin.** Puts the first names kids send on your Marquee show website up on your matrix, TV or projector.

This plugin runs the Marquee names script for you, so there are no files to upload and no Command Presets to set up.

## Set it up
1. On the FPP that plays your show: **Content Setup → Plugin Manager**, find **Marquee** and click **Install**.
2. On your website: **Marquee → Settings → Names in Lights → Connect your FPP**, copy the connection code.
3. On the FPP: **Content Setup → Marquee**, paste the code and click **Connect**.

Within a minute your website shows the setup check. Your screens, the names break and everything else are set on your website; the FPP picks up changes by itself.

## Your own names break audio
If your names break plays audio you made yourself, with an announcer, open **Content Setup → Marquee → Your own names break audio** and enter when the intro talking ends and when the closing starts (in seconds). Names are only said in that quiet part, about 3.3 seconds each, so they never talk over your announcer; the rest of the break shows names that were already said. Leave both empty if you use the names break built on your website.

## Kids' pictures
If you turn on kids' pictures on your website (Names in Lights → Messages & pictures), approved pictures go up on your screens too: the picture while the name is said, then the name. Needs FPP 10 or newer. Pictures are fetched from your website when they go up and aren't saved on the FPP.

## Already put the script on your FPP by hand?
Remove the old one so they don't both run: delete the FPPD_STARTED Command Preset that runs `marquee_names.py`, delete `marquee_names.py` from File Manager → Scripts, and restart FPPD. The plugin page reminds you if it finds it.

## What it sends, and where
- **To your own website** (the https:// address in your connection code):
  - what's playing (status, playlist, sequence, songs since the last names break), every check-in
  - after each names break, which names went up and whether each was shown and said (by the number your website gave them)
  - about every 10 minutes: your playlist and sequence names, the playlists in your schedule, your overlay model names, the plugin version and FPP's version. These fill the lists you pick from on your website; FPP's version is needed because kids' pictures only work on FPP 10 or newer, so your website hides the picture picker on older ones
  - this FPP's setup check
  - while you have a Marquee Support session open: this FPP's status, playlists, sequences and the plugin log
- **To the FPP players you list as screens on your website:** the kids' names and pictures, put up on an overlay model.

What your website then does with it is up to your website. For example, Marquee Support sees it during a support session, and Marquee's help assistant, if you turn it on, sends the setup check to the AI service you picked.

The website key is sent only in a request header and body, never in a web address, and only to https:// websites.

## What your website can make this FPP do
Anyone who can get into your website's admin can, through this plugin:
- start names break playlists between songs, in the middle of your show (after the song that's playing), or up to six after your show ends if names are still waiting
- skip your "send your name" sequence right after names went up
- stop your show playlists on a night you cancel on your website. Only the playlists you pick under **Names only during** are stopped (none picked = nothing is stopped), and a cancel lasts only for that night: it ends by itself, even if your website is offline.

While you have a Marquee Support session open, Marquee Support can also ask this FPP to run the setup check, set up the names break playlists again, restart the names script or show a test name. Each one shows in your support chat.

## Kids' names on the FPP
- The log never has kids' names in it, only their number from your website's Names in Lights list.
- Spoken names are saved in music (`fpp-marquee-voice-*`) and deleted 30 days after they were downloaded. The copies made while playing (`fpp-marquee-say-*`) and the break music with names mixed in (`fpp-marquee-names-mix-*`) go within a day.
- **Content Setup → Marquee → Delete saved spoken names now** deletes all of them right away.
- Pictures are fetched from your website when they go up and aren't saved.

## Files
- Settings (website address and private key): `plugindata/fpp-marquee/`
- Log: `logs/plugin-fpp-marquee.log`
- Everything the plugin puts in music starts with `fpp-marquee-`
- Playlists: Names in Lights, Names in Lights 1, Names in Lights 2 and Names in Lights (names mixed). If you build break audio on your website, your own Names in Lights playlist is changed to play it; a copy is saved first, and **Put my names break playlist back** on the plugin page restores it.

Uninstalling removes everything the plugin made: the website key, its files in music, its log and the playlists it made, and it puts your own names break playlist back. Updating or reinstalling keeps them.

## Help
Open an issue, or use **Marquee → Get help** on your website.
