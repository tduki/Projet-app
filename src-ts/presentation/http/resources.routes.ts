import { Router } from "express";
import type { Container } from "../../composition/container";
import { Resource, ResourceKind } from "../../domain/resources/Resource";
import { Id } from "../../domain/shared/Id";

export function createResourcesRouter(container: Container) {
  const router = Router();

  router.get("/", async (_req, res, next) => {
    try {
      const resources = await container.resourceRepository.list();
      res.json({
        resources: resources.map((r) => ({
          id: r.id.value,
          kind: r.kind,
          name: r.name,
          baseCreditsPerHour: r.baseCreditsPerHour
        }))
      });
    } catch (e) {
      next(e);
    }
  });

  router.get("/:id", async (req, res, next) => {
    try {
      const resource = await container.resourceRepository.getById(new Id(req.params.id));
      if (!resource) {
        return res.status(404).json({ error: { code: "RESOURCE_NOT_FOUND", message: "Resource not found." } });
      }
      res.json({
        resource: {
          id: resource.id.value,
          kind: resource.kind,
          name: resource.name,
          baseCreditsPerHour: resource.baseCreditsPerHour
        }
      });
    } catch (e) {
      next(e);
    }
  });

  router.post("/", async (req, res, next) => {
    try {
      const { id, kind, name, baseCreditsPerHour } = req.body ?? {};
      const resource = new Resource({
        id: new Id(String(id)),
        kind: String(kind) as ResourceKind,
        name: String(name),
        baseCreditsPerHour: Number(baseCreditsPerHour)
      });
      await container.resourceRepository.save(resource);
      res.status(201).json({
        resource: {
          id: resource.id.value,
          kind: resource.kind,
          name: resource.name,
          baseCreditsPerHour: resource.baseCreditsPerHour
        }
      });
    } catch (e) {
      next(e);
    }
  });

  return router;
}

