import { View } from "react-native"
import { Slot } from "expo-router"
import { useSafeAreaInsets } from "react-native-safe-area-context"

export function AuthLayout() {
    const insets = useSafeAreaInsets()

    return (
        <View className="flex-1 justify-center bg-white px-6" style={{ paddingTop: insets.top, paddingBottom: insets.bottom }}>
            <Slot />
        </View>
    )
}