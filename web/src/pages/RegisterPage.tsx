import { useTranslation } from "react-i18next"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Button } from "@/components/ui/button"
import { Link, useNavigate } from "react-router"
import { Card, CardContent } from "@/components/ui/card"
import { useState, type SubmitEvent } from "react"
import { api } from "@/lib/api"

export function RegisterPage() {
  const { t } = useTranslation()
  const [name, setName] = useState("")
  const [email, setEmail] = useState("")
  const [password, setPassword] = useState("")
  const [passwordConfirmation, setPasswordConfirmation] = useState("")
  const navigate = useNavigate()
  const [errors, setErrors] = useState<any>({})

  async function handle_submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    setErrors({})

    try {
      const data = await api("/auth/register", "POST", {
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
      })
      localStorage.setItem("token", data.token)
      navigate("/workflows")
    } catch (error: any) {
      setErrors(error.errors ?? { other: true })
    }
  }

  return (
    <Card className="w-full max-w-md">
      <CardContent>
        <form onSubmit={handle_submit} className="flex flex-col gap-6">
          <h1 className="text-4xl font-bold text-blue-900">{t("register.title")}</h1>

          <p>
            {t("register.hasAccount")}
            <Link to="/login" className="text-blue-900 underline">{t("register.toLogin")}</Link>
          </p>

          <div className="flex flex-col gap-2">
            <Label htmlFor="name" className="text-xl">{t("register.name")}</Label>
            <Input id="name" type="text" autoComplete="name" required
              value={name}
              onChange={(event) => setName(event.target.value)}
            />
          </div>

          <div className="flex flex-col gap-2">
            <Label htmlFor="email" className="text-xl">{t("login.email")}</Label>
            <Input id="email" type="email" autoComplete="email" required
              value={email}
              onChange={(event) => setEmail(event.target.value)}
            />
            {errors.email && (
              <p id="email-error" className="text-red-600">{t("register.emailError")}</p>
            )}
          </div>

          <div className="flex flex-col gap-2">
            <Label htmlFor="password" className="text-xl">{t("login.password")}</Label>
            <Input id="password" type="password" autoComplete="new-password" required minLength={8}
              value={password}
              onChange={(event) => setPassword(event.target.value)}
            />
            {errors.password && (
              <p id="password-error" className="text-red-600">{t("register.passwordError")}</p>
            )}
          </div>

          <div className="flex flex-col gap-2">
            <Label htmlFor="password-confirmation" className="text-xl">{t("register.passwordConfirmation")}</Label>
            <Input id="password-confirmation" type="password" autoComplete="new-password" required
              value={passwordConfirmation}
              onChange={(event) => setPasswordConfirmation(event.target.value)}
            />
          </div>

          {errors.other && (
            <p role="alert" className="text-red-600">{t("register.error")}</p>
          )}

          <Button type="submit" size="lg" className="text-xl bg-blue-900 hover:bg-blue-800">{t("register.submit")}</Button>

        </form>
      </CardContent>
    </Card>
  )
}