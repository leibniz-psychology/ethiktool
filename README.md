# Ethiktool

[![Main Workflow](https://github.com/leibniz-psychology/I3_Ethiktool/actions/workflows/wf-main.yml/badge.svg)](https://github.com/leibniz-psychology/I3_Ethiktool/actions/workflows/wf-main.yml)
[![Docker](https://badgen.net/badge/icon/docker?icon=docker&label)](https://portal.azure.com/)
![PHP](https://img.shields.io/badge/php-%23777BB4.svg?style=flat&logo=php&logoColor=white&label=8.2)
![Symfony](https://img.shields.io/badge/symfony-6.3-informational)

Web-frontend for the "Ethiktool" software, which supports applicants in writing their ethics proposal.

## Project Overview

|               |                             |
|:--------------|-----------------------------|
| Product Owner |                             |
| Developer     | [tw@leibniz-psychology.org] |
| dev url       | [ethiktool.dev.zpid.org]    |
| stg url       | [ethiktool.stg.zpid.org]    |
| beta url      | [ethiktool.beta.zpid.org]   |
| prod url      | [ethiktool.org]             |
| Language      | PHP 8.4.x                   |
| Framework     | Symfony 7.4.x               |
| CSS           | Bootstrap 5.x, Tailwind     |
| JS            | pure JS, popper.js          |

## Test container

To check and validate runtime/errors test locally.

### Complete local

Build your image and test it local

```bash
docker buildx build -t "ethiktool:local" .
docker run -d --name ethiktool -p 8081:80 ethiktool:local
```

### Run Container-Registry-images locally

To validate e.g. k8s errors, login to ACR, start local container and login:

Login to ACR:

```bash
az login
az acr login --name crzpiddev
```

Run the image:

```bash
docker run -d --name ethiktool -p 8081:80 crzpiddev.azurecr.io/ethiktool:latest
docker exec -it ethiktool bash
```

Open in browser:

[http://localhost:8081/en/main](http://localhost:8081/en/main)

[tw@leibniz-psychology.org]: mailto:tw@leibniz-psychology.org
[ethiktool.dev.zpid.org]: https://ethiktool.dev.zpid.org/de/main
[ethiktool.stg.zpid.org]: https://ethiktool.stg.zpid.org/de/main
[ethiktool.beta.zpid.org]: https://ethiktool.stg.zpid.org/de/main
[ethiktool.org]: https://ethiktool.org/de/main
