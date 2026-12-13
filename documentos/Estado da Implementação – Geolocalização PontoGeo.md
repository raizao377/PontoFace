# Estado da implementação — Geolocalização PontoGeo

## Implementado

- Calculadora Haversine com validação de coordenadas.
- Validador de geofence RN01.
- T01–T06 cobertos por testes unitários e feature.
- Terminal mínimo com latitude, longitude, raio e precisão máxima.
- Tentativas bloqueadas persistidas por usuário e terminal.
- Endpoint autenticado `POST /api/location/validate`.
- Fluxo backend bloqueia mock location, baixa precisão e localização fora da área.
- Nenhuma abertura de câmera existe nesta etapa.

## Ponto de parada

A implementação para nesta etapa antes da captura facial.

O próximo ciclo deve incluir:

1. Integração do endpoint no app Flutter.
2. Solicitação da permissão de localização.
3. Obtenção de precisão e detecção de mock location.
4. Tela vermelha com "Fora da área permitida".
5. Teste garantindo que a câmera não abre fora da área.
6. Cadastro administrativo completo de terminais.

## Contrato atual da API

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
