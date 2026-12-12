import { Text } from "react-native"
import { useTranslation } from "react-i18next"

export function ServicesPage() {
    const { t } = useTranslation()

    return <Text className="text-2xl font-bold text-black">{t("services.title")}</Text>
}