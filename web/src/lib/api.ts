const API_URL = import.meta.env.VITE_API_URL

export async function api(path: string, method = "GET", body?: object) {
  const response = await fetch(API_URL + path, {
    method,
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
      Authorization: `Bearer ${localStorage.getItem("token")}`,
    },
    body: JSON.stringify(body),
  })

  if (response.status === 204)
    return null
  const data = await response.json()
  if (!response.ok)
    throw data
  return data
}