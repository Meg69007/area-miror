import { Outlet } from "react-router"
import { LanguageSwitch } from "@/components/LanguageSwitch"

export function AuthLayout() {

  return (
    <div>

      <header className="flex justify-end px-6 py-3">
        <LanguageSwitch />
      </header>

      <main className="flex justify-center p-6">
        <div >
          <Outlet />
        </div>
      </main>

    </div>
  )
}