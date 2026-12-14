# ADR-0001: Adopción de Trunk-Based Development (TBD) en Fase de Construcción

- **Estado:** Aceptado
- **Fecha:** 2026-12-12
- **Decisores:** Equipo Pollitos Design (Aron Cachicatari, Johan Mamani, Luis Condori, Giorgini Disalvatore)

## Contexto y Problema

Durante la etapa inicial documental (v1.0–v2.2) se planteó GitFlow con ramas de larga duración (`develop` y `release/*`). Sin embargo, en la fase de Construcción (Semanas 11–16 del curso de Ingeniería de Software I), un equipo pequeño de 4 integrantes en Sprints semanales sufre conflictos de fusión tardíos, deriva de contratos OpenAPI y fricción al validar entregas continuas con CI/CD cuando mantiene ramas paralelas persistentes.

## Opciones Consideradas

1. **GitFlow tradicional (`main` + `develop` + `release/*`):** Rechazada para Construcción por introducir ramas de larga duración y demora en la integración continua.
2. **Trunk-Based Development (TBD) con ramas efímeras (`< 24 h`) hacia `main` protegida:** Elegida por alinear integración diaria, TDD por incremento pequeño, revisión cruzada rápida y despliegue desde un único tronco (`main`) etiquetado con SemVer.

## Decisión

Se adopta **Trunk-Based Development (TBD)**:
- `main` es el único tronco protegido (siempre verde, desplegable y etiquetado con SemVer `vX.Y.Z`).
- Todo cambio nace desde `main` en ramas efímeras `feature/<modulo>-<desc>` o `fix/<desc>` con vida `< 24 h`.
- La rama histórica `develop` se conserva únicamente como registro de la etapa documental v2.2 y deja de actuar como rama intermedia de larga duración.

## Consecuencias

- **Positivas:** Integración continua real, menos conflictos de merge, trazabilidad directa de PRs con HUD TDD + protocolo HRT y alineación total con Semana 11 y Semana 16 (publicación GHCR solo en `main`).
- **Requiere disciplina:** Ningún código incompleto entra a `main` sin pruebas TDD (`>= 80%`) ni aprobación `LGTM`.
