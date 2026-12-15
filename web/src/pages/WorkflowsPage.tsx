import { useTranslation } from "react-i18next"
import { useState, type SubmitEvent } from "react"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"

export function WorkflowsPage() {
  const { t } = useTranslation()
  const [senders, setSenders] = useState("")
  const [workflows, setWorkflows] = useState<string[]>([])

  function handle_submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    setWorkflows([...workflows, senders])
    setSenders("")
  }

  return (
    <div className="flex flex-col gap-4">
      <form onSubmit={handle_submit} className="flex flex-col gap-4">
        <h1 className="text-2xl font-bold text-blue-900">{t("workflows.title")}</h1>
        <p>{t("workflows.description")}</p>
        <Label htmlFor="senders">{t("workflows.senders")}</Label>
        <Input id="senders" value={senders} onChange={(event) => setSenders(event.target.value)} required />
        <Button type="submit" className="bg-blue-900 hover:bg-blue-800">{t("workflows.create")}</Button>
      </form>
      <h2 className="text-xl font-bold">{t("workflows.list")}</h2>
      <ul>
        {workflows.map((workflow, index) => <li key={index}>{workflow}</li>)}
      </ul>
    </div>
  )
}