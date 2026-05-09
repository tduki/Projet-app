import { createServer } from "./presentation/http/server";

const port = Number(process.env.PORT ?? 3000);

const app = createServer();
app.listen(port, () => {
  console.log(`API listening on http://localhost:${port}`);
});

