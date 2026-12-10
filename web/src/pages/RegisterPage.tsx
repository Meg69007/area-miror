import { useTranslation } from "react-i18next"

export function RegisterPage() {
  const { t } = useTranslation()

  return <h1 className="text-2xl font-bold">{t("register.title")}</h1>
}