import { useTranslation } from "react-i18next"

export function WorkflowsPage() {
  const { t } = useTranslation()

  return <h1 className="text-2xl font-bold">{t("workflows.title")}</h1>
}