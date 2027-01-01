FROM ubuntu:24.04 AS build

ARG BLOOD_VERSION=0.0.30
ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        clang \
        curl \
        git \
        lld \
        xz-utils \
    && rm -rf /var/lib/apt/lists/*

RUN set -eux; \
    arch="$(dpkg --print-architecture)"; \
    case "$arch" in \
        amd64) triple="linux-x86_64" ;; \
        arm64) triple="linux-arm64" ;; \
        *) echo "Unsupported architecture: $arch" >&2; exit 1 ;; \
    esac; \
    archive="blood-${BLOOD_VERSION}-${triple}.tar.gz"; \
    base="https://github.com/anomalyco/blood/releases/download/v${BLOOD_VERSION}"; \
    curl -fsSL "$base/$archive" -o "/tmp/$archive"; \
    curl -fsSL "$base/SHA256SUMS.txt" -o /tmp/SHA256SUMS.txt; \
    (cd /tmp && grep "  ${archive}$" SHA256SUMS.txt > "$archive.sha256" && sha256sum -c "$archive.sha256"); \
    mkdir -p /opt/blood; \
    tar -xzf "/tmp/$archive" -C /opt/blood; \
    /opt/blood/blood --version

ENV PATH="/opt/blood:${PATH}" \
    BLOOD_TOOLCHAIN_AUTO=1

WORKDIR /src
COPY package.blood package.lock ./
COPY src ./src

RUN blood build -o /out/blood-service

FROM ubuntu:24.04 AS runtime

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl \
    && rm -rf /var/lib/apt/lists/* \
    && useradd --system --uid 10001 --create-home --shell /usr/sbin/nologin blood

COPY --from=build /out/blood-service /usr/local/bin/blood-service

ENV BLOOD_PORT=8080

EXPOSE 8080

USER blood

HEALTHCHECK --interval=10s --timeout=3s --start-period=5s --retries=3 \
    CMD curl -fsS "http://127.0.0.1:${BLOOD_PORT}/health" || exit 1

ENTRYPOINT ["/usr/local/bin/blood-service"]
