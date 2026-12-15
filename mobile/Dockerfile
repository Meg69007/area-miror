FROM reactnativecommunity/react-native-android:v22.0 AS build
WORKDIR /app
COPY . .
RUN npm ci
RUN npx expo prebuild --platform android
RUN cd android && ./gradlew assembleRelease

FROM alpine:3
COPY --from=build /app/android/app/build/outputs/apk/release/app-release.apk /client.apk
CMD ["cp", "/client.apk", "/apk/client.apk"]
