import { useTranslation } from "react-i18next"

export function ServicesPage() {
  const { t } = useTranslation()

  return <h1 className="text-2xl font-bold">{t("services.title")}</h1>
}