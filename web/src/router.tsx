import { createBrowserRouter, Navigate } from "react-router"
import { AppLayout } from "@/layouts/AppLayout"
import { AuthLayout } from "@/layouts/AuthLayout"
import { LoginPage } from "@/pages/LoginPage"
import { RegisterPage } from "@/pages/RegisterPage"
import { ServicesPage } from "@/pages/ServicesPage"
import { WorkflowsPage } from "@/pages/WorkflowsPage"
import { NotFoundPage } from "@/pages/NotfoundPage"

export const router = createBrowserRouter([

  { path: "/", element: <Navigate to="/workflows" replace /> },

  {
    element: <AuthLayout />,
    children: [
      { path: "/login", element: <LoginPage /> },
      { path: "/register", element: <RegisterPage /> },
    ],
  },

  {
    element: <AppLayout />,
    children: [
      { path: "/workflows", element: <WorkflowsPage /> },
      { path: "/services", element: <ServicesPage /> },
    ],
  },

  { path: "*", element: <NotFoundPage /> },
])