FROM node:20-alpine

WORKDIR /app

COPY client/package.json client/package-lock.json ./
RUN npm ci

# Bake sources into the image: Docker Desktop/WSL bind-mounts of ./client
# often appear empty and break `npm run dev`.
COPY client/ ./

EXPOSE 9000

CMD ["npm", "run", "dev", "--", "--hostname", "0.0.0.0", "--port", "9000"]
