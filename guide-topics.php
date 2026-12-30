<?php
declare(strict_types=1);
return json_decode(<<<'GUIDES'
{
  "install": {
    "cat": "pc",
    "related": [
      "webview",
      "arch",
      "start"
    ],
    "image": "pc.webp"
  },
  "record": {
    "cat": "record",
    "related": [
      "recfail",
      "ts",
      "keyboard"
    ],
    "image": "record.webp"
  },
  "pair": {
    "cat": "tv",
    "related": [
      "key",
      "upload",
      "refresh"
    ],
    "image": "tv.webp"
  },
  "arch": {
    "cat": "pc",
    "related": [
      "install",
      "webview",
      "apk"
    ],
    "image": "pc.webp"
  },
  "webview": {
    "cat": "pc",
    "related": [
      "install",
      "arch",
      "profile"
    ],
    "image": "pc.webp",
    "doc": "https://developer.microsoft.com/en-us/microsoft-edge/webview2/"
  },
  "apk": {
    "cat": "tv",
    "related": [
      "install",
      "fire",
      "pair"
    ],
    "image": "tv.webp"
  },
  "profile": {
    "cat": "pc",
    "related": [
      "install",
      "rename",
      "fav"
    ],
    "image": "manage.jpg"
  },
  "hdmi": {
    "cat": "sound",
    "related": [
      "sound",
      "tracks",
      "keyboard"
    ],
    "image": "sound.webp",
    "doc": "https://support.microsoft.com/en-us/windows/fix-sound-or-audio-problems-in-windows-73025246-b61c-40fb-671a-2535c7cd56c8"
  },
  "key": {
    "cat": "tv",
    "related": [
      "pair",
      "pin",
      "refresh"
    ],
    "image": "tv.webp"
  },
  "upload": {
    "cat": "tv",
    "related": [
      "pair",
      "size",
      "local"
    ],
    "image": "tv.webp"
  },
  "refresh": {
    "cat": "tv",
    "related": [
      "pair",
      "key",
      "sync"
    ],
    "image": "tv.webp"
  },
  "pin": {
    "cat": "tv",
    "related": [
      "key",
      "privacy",
      "pair"
    ],
    "image": "tv.webp"
  },
  "update": {
    "cat": "tv",
    "related": [
      "fire",
      "apk",
      "sound"
    ],
    "image": "tv.webp"
  },
  "license": {
    "cat": "tv",
    "related": [
      "install",
      "pair",
      "xtream"
    ],
    "image": "pc.webp"
  },
  "size": {
    "cat": "list",
    "related": [
      "upload",
      "xtream",
      "local"
    ],
    "image": "file.jpg"
  },
  "encoding": {
    "cat": "list",
    "related": [
      "groups",
      "search",
      "local"
    ],
    "image": "list.webp"
  },
  "sync": {
    "cat": "list",
    "related": [
      "rename",
      "refresh",
      "local"
    ],
    "image": "manage.jpg"
  },
  "direct": {
    "cat": "list",
    "related": [
      "m3u-m3u8",
      "sync",
      "privacy"
    ],
    "image": "direct.jpg"
  },
  "start": {
    "cat": "list",
    "related": [
      "groups",
      "direct",
      "encoding"
    ],
    "image": "file.jpg"
  },
  "multi": {
    "cat": "list",
    "related": [
      "profile",
      "fav",
      "rename"
    ],
    "image": "manage.jpg"
  },
  "pages": {
    "cat": "list",
    "related": [
      "search",
      "size",
      "groups"
    ],
    "image": "library.jpg"
  },
  "tracks": {
    "cat": "sound",
    "related": [
      "subs",
      "sound",
      "hdmi"
    ],
    "image": "sound.webp"
  },
  "subs": {
    "cat": "sound",
    "related": [
      "tracks",
      "vod",
      "episodes"
    ],
    "image": "movies.jpg"
  },
  "fav": {
    "cat": "list",
    "related": [
      "multi",
      "history",
      "search"
    ],
    "image": "favorites.jpg"
  },
  "history": {
    "cat": "list",
    "related": [
      "fav",
      "resume",
      "profile"
    ],
    "image": "library.jpg"
  },
  "resume": {
    "cat": "pc",
    "related": [
      "history",
      "episodes",
      "keyboard"
    ],
    "image": "movies.jpg"
  },
  "replay": {
    "cat": "tv",
    "related": [
      "epg",
      "record",
      "xtream"
    ],
    "image": "tv.webp"
  },
  "epg": {
    "cat": "tv",
    "related": [
      "replay",
      "xtream",
      "privacy"
    ],
    "image": "tv.webp"
  },
  "episodes": {
    "cat": "list",
    "related": [
      "vod",
      "resume",
      "xtream"
    ],
    "image": "series.jpg"
  },
  "other": {
    "cat": "list",
    "related": [
      "groups",
      "xtream",
      "sync"
    ],
    "image": "library.jpg"
  },
  "recfail": {
    "cat": "record",
    "related": [
      "record",
      "storage",
      "ts"
    ],
    "image": "record.webp"
  },
  "ts": {
    "cat": "record",
    "related": [
      "record",
      "recfail",
      "tracks"
    ],
    "image": "record.webp"
  },
  "storage": {
    "cat": "record",
    "related": [
      "data",
      "record",
      "recfail"
    ],
    "image": "record.webp"
  },
  "wifi": {
    "cat": "network",
    "related": [
      "buffer",
      "data",
      "hdmi"
    ],
    "image": "network.webp"
  },
  "data": {
    "cat": "network",
    "related": [
      "wifi",
      "storage",
      "buffer"
    ],
    "image": "network.webp"
  },
  "m3u-m3u8": {
    "cat": "list",
    "image": "m3u.jpg"
  },
  "sound": {
    "cat": "sound",
    "image": "sound.webp"
  },
  "xtream": {
    "cat": "list",
    "image": "xt.jpg"
  },
  "errors": {
    "cat": "network",
    "image": "m3u.jpg"
  },
  "logos": {
    "cat": "list",
    "image": "library.jpg"
  },
  "search": {
    "cat": "list",
    "image": "search.jpg"
  },
  "groups": {
    "cat": "list",
    "image": "library.jpg"
  },
  "local": {
    "cat": "list",
    "image": "file.jpg"
  },
  "fire": {
    "cat": "tv",
    "image": "tv.webp"
  },
  "rename": {
    "cat": "list",
    "image": "manage.jpg"
  },
  "radio": {
    "cat": "list",
    "image": "radio.jpg"
  },
  "vod": {
    "cat": "list",
    "image": "series.jpg"
  },
  "keyboard": {
    "cat": "pc",
    "image": "pc.webp"
  },
  "buffer": {
    "cat": "network",
    "image": "network.webp"
  },
  "privacy": {
    "cat": "network",
    "image": "list.webp"
  }
}
GUIDES, true, 512, JSON_THROW_ON_ERROR);
