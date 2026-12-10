import { Link } from "react-router"
import { useTranslation } from "react-i18next"

export function NotFoundPage() {
  const { t } = useTranslation()

  return (
    <main>
      <h1 className="text-2xl font-bold">{t("notFound.title")}</h1>
      <Link to="/" className="underline"> {t("notFound.back")} </Link>
    </main>
  )
}