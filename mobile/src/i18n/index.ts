import i18n from "i18next"
import { initReactI18next } from "react-i18next"
import { getLocales } from "expo-localization"
import en from "./en.json"
import fr from "./fr.json"

let language = "fr"

if (getLocales()[0]?.languageCode === "en")
    language = "en"

i18n.use(initReactI18next).init({
    resources: {
        fr: { translation: fr },
        en: { translation: en },
    },
    lng: language,
    fallbackLng: "fr",
    interpolation: { escapeValue: false },
})

export default i18n