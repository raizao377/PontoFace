# Estado da implementação — Geolocalização PontoGeo

## Implementado

### Backend

- Calculadora Haversine com validação de coordenadas.
- Validador de geofence RN01.
- T01–T06 cobertos por testes unitários e feature.
- Terminal com nome, latitude, longitude, raio e precisão máxima.
- Vínculo N:N entre colaboradores e terminais (`terminal_user`).
- Perfis `admin` e `employee` (`users.role`) com acesso ao painel restrito ao admin.
- Tentativas bloqueadas persistidas por usuário e terminal.
- Autenticação via Sanctum (`POST /api/login`) e `GET /api/server-time`.
- Endpoint autenticado `GET /api/terminals` (apenas terminais ativos vinculados ao colaborador).
- Endpoint autenticado `POST /api/location/validate` com escopo por vínculo (403 para terminal não vinculado).
- Fluxo bloqueia mock location, baixa precisão, localização fora da área e terminal inativo.
- Painel Filament 5 em `/admin` com CRUD de terminais e colaboradores (perfil e vínculos).
- 38 testes de backend.

### App Flutter

- Telas de login, splash e home.
- Sincronização com `GET /api/server-time`.
- Busca de terminais após o login, com seleção (dropdown) quando há mais de um e seleção automática quando há apenas um.
- Validação bloqueada quando o colaborador não possui terminal vinculado.
- Solicitação da permissão de localização, obtenção da precisão e detecção de mock location.
- Tela vermelha com "Fora da área permitida" quando a validação é bloqueada.
- A câmera não abre fora da área.
- Fluxo de captura facial e envio de registro de ponto (`POST /api/face/challenges`, `POST /api/time-entries`).
- Histórico de registros no app (`GET /api/time-entries`).
- 6 testes de widget.

### Ponto / Face (F3)

- Desafio facial (`/api/face/challenges`) e registro de ponto (`/api/time-entries`) implementados.
- `RegisterTimeEntry` valida desafio, geofence e verificação facial antes de gravar.
- Histórico de registros no painel Filament (somente leitura).

## Ponto de parada

Fluxo F3 implementado no código (WIP na branch); validar integração ponta-a-ponta com serviço facial/ambiente.

## Próximo ciclo

1. Consolidar/validar F3 em ambiente (serviço facial, device real) e cobrir gaps de testes.
2. Evoluir histórico (filtros/período/exportação) conforme necessidade operacional.

## Contrato atual da API

Login:

```json
POST /api/login
{
  "email": "colaborador@pontogeo.test",
  "password": "password"
}
```

Terminais vinculados:

```json
GET /api/terminals
Authorization: Bearer <token>

{
  "terminals": [
    {
      "id": 1,
      "name": "Matriz",
      "latitude": -23.5505,
      "longitude": -46.6333,
      "radius_meters": 100,
      "maximum_accuracy_meters": 20
    }
  ]
}
```

Validação de localização:

```json
POST /api/location/validate
{
  "terminal_id": 1,
  "latitude": -23.5505,
  "longitude": -46.6333,
  "accuracy_meters": 10,
  "is_mock_location": false
}
```

Resposta válida:

```json
{
  "allowed": true,
  "reason": null,
  "distance_meters": 0
}
```

Resposta bloqueada:

```json
{
  "allowed": false,
  "reason": "outside_area",
  "distance_meters": 1112.19
}
```

Motivos implementados:

- `mock_location`
- `low_accuracy`
- `outside_area`
- `terminal_inactive`

O endpoint responde `403` quando o terminal informado não está vinculado ao colaborador autenticado.
