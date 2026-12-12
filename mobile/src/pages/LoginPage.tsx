import { Text } from "react-native"
import { useTranslation } from "react-i18next"

export function LoginPage() {
    const { t } = useTranslation()

    return <Text className="text-2xl font-bold text-black">{t("login.title")}</Text>
}