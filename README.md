![gazmap](capa-gazmap-grande.gif)

# GAZMAP 🥾

<a href="README.pt-BR.md"><img src="https://img.shields.io/badge/Ler%20em-Portugu%C3%AAs-009c3b?style=for-the-badge" alt="Ler em Português"></a>

**POWERED BY GAZIRE** · Official site: [gazire.com.br/gazmap](https://www.gazire.com.br/gazmap)

**Free, open and offline trail app.** Record walks, hikes, runs and bike rides with GPS, even with no phone signal.

> No subscription, no ads, no required account. Your data stays on your phone.
> GPL v3 license: anyone can use, study, modify and share it, and improvements stay open.

The app itself is in Portuguese.

## Why GAZMAP exists

Popular fitness apps have been moving features that used to be free (such as offline maps, year in review and rankings) behind subscriptions. GAZMAP goes the other way: the essentials are free forever, and the code belongs to the community.

## Features (v0.3)

- 🎯 **4 activities** (Hike, Walk, Run, Bike), GPS with the screen off, auto pause, "hold to finish"
- 🔵 **Direction arrow** on your position, map that rotates with you or stays north up, and Topographic, Streets and Satellite (online only) maps
- 📱 **3 screen modes** (map and data, map only, data only) and a **Trails tab** with import, export, search and filters
- 👣 **Steps and cadence**, with distance estimation when GPS fails
- 🔊 Configurable **voice alerts** (500 m to 20 km, or 5 to 60 min)
- 🆘 **SOS by SMS without internet**, trail plan, "Are you OK?", battery warning, sunset alert, rescue signal and emergency card
- 🗺️ **Free offline maps**: search by name, Minas Gerais package, surroundings of routes
- 🧭 **Route navigation** with off-route alert and "go back the way I came"
- 📁 **GPX, TCX and FIT**: import and export activities and routes (including .fit.gz files exported from other apps)
- 🥇 **Best Lap**: records, live ghost and favorite segments
- 👥 **Group Mode without internet**: group map, messages, ranking with GAZ points, podium and an SOS that travels from phone to phone
- 📊 Year in review, heat map, achievements and places marked with a photo
- 🌐 Optional: live location by link

See what comes next in the [ROADMAP](ROADMAP.md).

The app ships with no live-location address. To use it, type the address of your own site in Settings ([how to set up your server](server/wordpress/README.md)).

## Install (Android)

1. Go to [gazire.com.br/gazmap](https://www.gazire.com.br/gazmap) and tap **Baixar para Android** (Download for Android), or download `gazmap.apk` from [Releases](https://github.com/gazzire/gazmap/releases)
2. On your phone, allow "install apps from unknown sources"
3. Open GAZMAP and allow location access

**Tip:** if recording stops with the screen off, turn off battery optimization for GAZMAP (Settings → Apps → GAZMAP → Battery → Unrestricted).

## Development

Requirements: [Flutter (latest stable)](https://docs.flutter.dev/get-started/install) and JDK 17.

```bash
git clone https://github.com/gazzire/gazmap.git
cd gazmap
bash tool/setup_android.sh   # generates the android/ folder with permissions
flutter pub get
flutter test
flutter run
```

On every push, GitHub Actions builds the APK. When a `v*` tag is created, the APK is published in Releases.

### Architecture

```
lib/
├── main.dart                 # startup and theme
├── models/                   # Track, TrackPoint, statistics
├── services/
│   ├── recorder.dart         # GPS, live statistics, voice
│   ├── database.dart         # local SQLite
│   ├── tile_cache.dart       # map cache and area download
│   ├── place_search.dart     # place search (Nominatim/OSM)
│   ├── gpx.dart              # GPX export
│   └── settings.dart         # preferences
├── screens/                  # screens
└── widgets/                  # base map, statistics, elevation
```

Main decisions:
- **Offline-first:** local SQLite; no server needed
- **Reliable statistics:** GPS accuracy filter, impossible jumps discarded and altitude hysteresis (avoids the "phantom climb")
- **No heavy dependencies:** state with `ChangeNotifier`, charts with `CustomPainter`

## Contributing

Contributions are very welcome! Read [CONTRIBUTING](CONTRIBUTING.md).

## Credits

- Map data © [OpenStreetMap contributors](https://www.openstreetmap.org/copyright)
- Topographic map © [OpenTopoMap](https://opentopomap.org) (CC-BY-SA)
- Place search: [Nominatim](https://nominatim.org)

Free map servers have usage limits. GAZMAP limits the size of each download and identifies itself properly. For heavy use, set up your own map server in **Ajustes → Servidor próprio** (Settings → Own server).

## License

[GPL v3](LICENSE) © André Gazire and contributors. **POWERED BY GAZIRE.**

Additional term (GPL v3, section 7b): modified versions must preserve the "POWERED BY GAZIRE" attribution in the app and in the documentation. Details in the [NOTICE](NOTICE) file.
