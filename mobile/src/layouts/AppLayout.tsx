import { Tabs } from "expo-router/tabs"
import { useTranslation } from "react-i18next"

export function AppLayout() {
    const { t } = useTranslation()

    return (
        <Tabs screenOptions={{ sceneStyle: { backgroundColor:"white", padding:20 } }}>
            <Tabs.Screen name="workflows" options={{ title:t("nav.workflows") }} />
            <Tabs.Screen name="services" options={{ title:t("nav.services") }} />
        </Tabs>
    )
}