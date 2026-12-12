import { Text, View } from "react-native"
import { Link } from "expo-router"
import { useTranslation } from "react-i18next"

export function NotFoundPage() {
    const { t } = useTranslation()

    return (
        <View className="flex-1 items-center justify-center gap-4 bg-white">
            <Text className="text-2xl font-bold text-black">{t("notFound.title")}</Text>
            <Link href="/" className="text-blue-600 underline"> {t("notFound.back")} </Link>
        </View>
    )
}