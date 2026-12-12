# AREA mobile

Application Android (Expo, React Native, NativeWind).

## Lancer en développement

    nvm use
    npm ci
    npx expo start

Scanner le QR code avec Expo Go (même Wi-Fi que le PC).

## Structure

- `src/app/` : routes (expo-router), une ligne par fichier
- `src/layouts/` : AuthLayout (sans onglets), AppLayout (onglets)
- `src/pages/` : un fichier par écran
- `src/i18n/` : traductions FR / EN