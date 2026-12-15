FROM node:24-alpine AS build
ARG VITE_API_URL
WORKDIR /app
COPY . .
RUN npm ci
RUN npm run build

FROM nginx:1.30-alpine
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist /usr/share/nginx/html
