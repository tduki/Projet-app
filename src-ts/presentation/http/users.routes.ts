import { Router } from "express";
import { Id } from "../../domain/shared/Id";
import { User } from "../../domain/users/User";
import type { Container } from "../../composition/container";

export function createUsersRouter(container: Container) {
  const router = Router();

  router.get("/", async (_req, res, next) => {
    try {
      const users = await container.userRepository.list();
      res.json({ users: users.map((u) => ({ id: u.id.value, name: u.name })) });
    } catch (e) {
      next(e);
    }
  });

  router.get("/:id", async (req, res, next) => {
    try {
      const user = await container.userRepository.getById(new Id(req.params.id));
      if (!user) return res.status(404).json({ error: { code: "USER_NOT_FOUND", message: "User not found." } });
      res.json({ user: { id: user.id.value, name: user.name } });
    } catch (e) {
      next(e);
    }
  });

  router.post("/", async (req, res, next) => {
    try {
      const { id, name } = req.body ?? {};
      const user = new User({ id: new Id(String(id)), name: String(name) });
      await container.userRepository.save(user);
      res.status(201).json({ user: { id: user.id.value, name: user.name } });
    } catch (e) {
      next(e);
    }
  });

  router.post("/:id/credits/grant", async (req, res, next) => {
    try {
      const credits = Number(req.body?.credits);
      await container.reservationService.grantMonthlyCredits({ userId: req.params.id, credits });
      const balance = await container.creditLedgerRepository.getBalance(new Id(req.params.id));
      res.json({ ok: true, balance: balance.value });
    } catch (e) {
      next(e);
    }
  });

  return router;
}

