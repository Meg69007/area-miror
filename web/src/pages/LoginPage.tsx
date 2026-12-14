import { useTranslation } from "react-i18next"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Button } from "@/components/ui/button"
import { Link,useNavigate} from "react-router"
import { Card, CardContent } from "@/components/ui/card"
import { useState, type SubmitEvent } from "react"
import { api } from "@/lib/api"


export function LoginPage() {
  const { t } = useTranslation()
  const [email, setEmail] = useState("")
  const [password, setPassword] = useState("")
  const navigate = useNavigate()
  const [error, setError] = useState(false)

  async function handle_submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    setError(false)
    try {
      const data = await api("/auth/login", "POST", { email, password })
      localStorage.setItem("token", data.token)
      navigate("/workflows")
    } catch {
      setError(true)
    }
  }

  return (
    <Card className="w-full max-w-md">
      <CardContent>
        <form onSubmit={handle_submit} className="flex flex-col gap-6">
          <h1 className="text-4xl font-bold text-blue-900">{t("login.title")}</h1>

          <p className="text-muted-foreground">
            {t("login.noAccount")}{" "}
            <Link to="/register" className="text-blue-900 underline">{t("login.toRegister")}</Link>
          </p>

          <div className="flex flex-col gap-2">
            <Label htmlFor="email" className="text-xl">{t("login.email")}</Label>
            <Input id="email" type="email" autoComplete="email" required
              value={email}
              onChange={(event) => setEmail(event.target.value)}
            />
          </div>

          <div className="flex flex-col gap-2">
            <Label htmlFor="password" className="text-xl">{t("login.password")}</Label>
            <Input id="password" type="password" autoComplete="current-password" required
              value={password}
              onChange={(event) => setPassword(event.target.value)}
            />
          </div>

          {error && (
            <p role="alert" className="text-red-600">{t("login.error")}</p>
          )}

          <Button type="submit" size="lg" className="text-xl bg-blue-900 hover:bg-blue-800">{t("login.submit")}</Button>

        </form>
      </CardContent>
    </Card>
  )
}