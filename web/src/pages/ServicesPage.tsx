import { useTranslation } from "react-i18next"
import { Card, CardContent } from "@/components/ui/card"
import { useEffect, useState } from "react"
import { api } from "@/lib/api"
import { useSearchParams } from "react-router"
import { Button } from "@/components/ui/button"

export function ServicesPage() {
  const { t } = useTranslation()
  const [status, setStatus] = useState("")
  const [searchParams,setSearchParams] = useSearchParams()
  const res = searchParams.get("status")

  useEffect(() => {
    api("/connections")
      .then((response) => {
        const google = response.data.find((connection: any) => connection.service === "google")
        if (google)
          setStatus(google.status)
      })
      .catch(() => null)
  }, [])

  async function connect() {
    const response = await api("/services/google/connect")
    window.location.href = response.url
  }

  async function disconnect() {
    await api("/connections/google", "DELETE")
    setStatus("")
    setSearchParams({})
  }

  return (
    <div className="flex flex-col gap-6">
      <h1 className="text-4xl font-bold text-blue-900">{t("services.title")}</h1>

      {res === "connected" && (
        <p role="status" className="font-medium text-green-700">{t("services.connectSuccess")}</p>
      )}
      {res === "error" && (
        <p role="alert" className="font-medium text-red-600">{t("services.connectError")}</p>
      )}

      <Card>
        <CardContent className="flex items-center gap-4">

          <div>
            <h2 className="text-xl font-bold">{t("services.google")}</h2>
            <p >{t("services.googleDescription")}</p>

            {status === "connected" && (
              <p className="font-medium text-green-700">{t("services.connected")}</p>
            )}
            {status === "reconnect_required" && (
              <p className="font-medium text-red-700">{t("services.reconnect")}</p>
            )}
            {status === "" && (
              <p className="text-muted-foreground">{t("services.notConnected")}</p>
            )}

          </div>

          {status !== "connected" && (
            <Button size="lg" className="bg-blue-900 hover:bg-blue-800" onClick={connect}>
              {t("services.connect")}
            </Button>
          )}

          {status === "connected" && (
            <Button size="lg" className="bg-blue-900 hover:bg-blue-800" onClick={disconnect}>
              {t("services.disconnect")}
            </Button>
          )}

        </CardContent>
      </Card>
    </div>
  )
}