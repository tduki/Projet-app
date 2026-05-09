import type { Request, Response, NextFunction } from "express";
import { DomainError } from "../../domain/shared/DomainError";

export function errorHandler(err: unknown, _req: Request, res: Response, _next: NextFunction) {
  if (err instanceof DomainError) {
    const status =
      err.code === "USER_NOT_FOUND" ||
      err.code === "RESOURCE_NOT_FOUND" ||
      err.code === "RESERVATION_NOT_FOUND"
        ? 404
        : err.code === "RESOURCE_UNAVAILABLE" || err.code === "CREDITS_INSUFFICIENT"
          ? 409
          : 400;

    return res.status(status).json({ error: { code: err.code, message: err.message } });
  }

  return res.status(500).json({ error: { code: "INTERNAL", message: "Internal server error" } });
}

