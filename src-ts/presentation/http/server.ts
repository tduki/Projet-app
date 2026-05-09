import cors from "cors";
import express from "express";
import { json } from "express";
import { buildContainer } from "../../composition/container";
import { createUsersRouter } from "./users.routes";
import { createResourcesRouter } from "./resources.routes";
import { createReservationsRouter } from "./reservations.routes";
import { errorHandler } from "./httpErrors";

export function createServer() {
  const app = express();
  app.use(cors());
  app.use(json());

  const container = buildContainer();

  app.get("/health", (_req, res) => res.json({ ok: true }));
  app.use("/users", createUsersRouter(container));
  app.use("/resources", createResourcesRouter(container));
  app.use("/reservations", createReservationsRouter(container));
  app.use(errorHandler);

  return app;
}

