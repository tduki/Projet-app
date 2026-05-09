import { Router } from "express";
import type { Container } from "../../composition/container";
import { Id } from "../../domain/shared/Id";

export function createReservationsRouter(container: Container) {
  const router = Router();

  router.post("/", async (req, res, next) => {
    try {
      const { userId, resourceIds, start, end } = req.body ?? {};
      const reservation = await container.reservationService.createReservation({
        userId: String(userId),
        resourceIds: Array.isArray(resourceIds) ? resourceIds.map(String) : [],
        start: String(start),
        end: String(end)
      });

      const balance = await container.creditLedgerRepository.getBalance(reservation.userId);
      res.status(201).json({
        reservation: {
          id: reservation.id.value,
          userId: reservation.userId.value,
          resourceIds: reservation.resourceIds.map((r) => r.value),
          start: reservation.timeRange.start.toISOString(),
          end: reservation.timeRange.end.toISOString(),
          status: reservation.status,
          debitedCredits: reservation.debitedCredits.value
        },
        balance: balance.value
      });
    } catch (e) {
      next(e);
    }
  });

  router.post("/:id/cancel", async (req, res, next) => {
    try {
      const result = await container.reservationService.cancelReservation({ reservationId: req.params.id });
      const reservation = "reservation" in result ? result.reservation : result;
      const balance = await container.creditLedgerRepository.getBalance(reservation.userId);
      res.json({ ...result, balance: balance.value });
    } catch (e) {
      next(e);
    }
  });

  router.get("/by-user/:userId", async (req, res, next) => {
    try {
      const reservations = await container.reservationService.listReservationsByUser({
        userId: req.params.userId
      });
      res.json({
        reservations: reservations.map((r) => ({
          id: r.id.value,
          userId: r.userId.value,
          resourceIds: r.resourceIds.map((x) => x.value),
          start: r.timeRange.start.toISOString(),
          end: r.timeRange.end.toISOString(),
          status: r.status,
          debitedCredits: r.debitedCredits.value,
          createdAt: r.createdAt.toISOString(),
          cancelledAt: r.cancelledAt?.toISOString()
        }))
      });
    } catch (e) {
      next(e);
    }
  });

  router.get("/balance/:userId", async (req, res, next) => {
    try {
      const balance = await container.creditLedgerRepository.getBalance(new Id(req.params.userId));
      res.json({ userId: req.params.userId, balance: balance.value });
    } catch (e) {
      next(e);
    }
  });

  return router;
}

