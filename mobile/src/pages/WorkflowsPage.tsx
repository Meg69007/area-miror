import { Text } from "react-native"
import { useTranslation } from "react-i18next"

export function WorkflowsPage() {
    const { t } = useTranslation()

    return <Text className="text-2xl font-bold text-black">{t("workflows.title")}</Text>
}