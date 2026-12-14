import { useTranslation } from "react-i18next"
import { Button } from "@/components/ui/button"

export function LanguageSwitch() {

    const { t, i18n } = useTranslation()

    function switchLanguage() {
        if (i18n.resolvedLanguage === "fr") {
            i18n.changeLanguage("en")
        } else {
            i18n.changeLanguage("fr")
        }
    }

    return (
        <Button
            size="sm"
            aria-label={t("language.switchLabel")}
            onClick={switchLanguage}
            className=" bg-blue-900 hover:bg-blue-800"
        >
            {t("language.switch")}
        </Button>
    )
}