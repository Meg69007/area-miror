import { NavLink, Outlet, Navigate, useNavigate} from "react-router"
import { useTranslation } from "react-i18next"
import { LanguageSwitch } from "@/components/LanguageSwitch"
import { Button } from "@/components/ui/button"
import { api } from "@/lib/api"

function linkClass({ isActive }: { isActive: boolean }) {
  if (isActive)
    return "text-sm font-medium"
  return "text-sm text-muted-foreground"
}

export function AppLayout() {
  const { t } = useTranslation()
  const navigate = useNavigate()

  async function logout() {
    await api("/auth/logout", "POST").catch(() => null)
    localStorage.removeItem("token")
    navigate("/login")
  }

  if (!localStorage.getItem("token"))
    return <Navigate to="/login" replace/>

  return (
    <div>

      <header className="flex items-center justify-between border-b px-6 py-3">

        <div className="flex items-center gap-6">
          <span className="text-lg font-bold">AREA</span>

          <nav aria-label={t("nav.label")} className="flex gap-4">
            <NavLink to="/workflows" className={linkClass}> {t("nav.workflows")} </NavLink>
            <NavLink to="/services" className={linkClass}> {t("nav.services")} </NavLink>
          </nav>
        </div>

        <div className="flex items-center gap-2">
          <LanguageSwitch />
          <Button variant="outline" size="sm" onClick={logout}>{t("nav.logout")}</Button>
        </div>

      </header>

      <main className="flex p-6 justify-center">
        <Outlet />
      </main>

    </div>
  )
}