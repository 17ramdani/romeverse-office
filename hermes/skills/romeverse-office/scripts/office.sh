#!/usr/bin/env bash
# Romeverse AI Office — jembatan Hermes → API kantor (Laravel).
# Token dibaca dari env ROMEVERSE_OFFICE_TOKEN (diisi di ~/.hermes/.env), tidak pernah dicetak.
#
#   office.sh agents                         daftar agent: ruang, status, tugas
#   office.sh jobdesk                        aturan kantor + routing jenis tugas → agent
#   office.sh jobdesk <slug>                 job desk + system prompt satu agent
#   office.sh assign <slug> <task_type> "<tugas>" [ruang]
#   office.sh status <slug> <status>         working|meeting|break|idle|offline
#   office.sh move <slug> <ruang>            work|pantry|corridor|meeting|lobby|lounge
#   office.sh done <slug>                    kosongkan tugas, status idle
set -uo pipefail

DOMAIN="${ROMEVERSE_OFFICE_DOMAIN:-romeverse.space}"
# Hermes berjalan di server yang sama: sambung lokal ke 127.0.0.1 tapi tetap
# memakai nama domain, jadi sertifikat SSL tervalidasi normal.
BASE="https://${DOMAIN}"
CURL=(curl -sS --max-time 20 --resolve "${DOMAIN}:443:127.0.0.1" -H "Accept: application/json")

die() { echo "ERROR: $*" >&2; exit 2; }
json() { python3 -c 'import json,sys; a=sys.argv[1:]; print(json.dumps({a[i]: (None if a[i+1]=="__null__" else a[i+1]) for i in range(0,len(a),2)}))' "$@"; }

get() {
    "${CURL[@]}" -w '\nHTTP %{http_code}\n' "${BASE}$1"
}

patch() {
    [[ -n "${ROMEVERSE_OFFICE_TOKEN:-}" ]] || die "ROMEVERSE_OFFICE_TOKEN belum diatur di ~/.hermes/.env"
    local out code
    out=$("${CURL[@]}" -X PATCH -H "Content-Type: application/json" \
        -H "Authorization: Bearer ${ROMEVERSE_OFFICE_TOKEN}" \
        -d "$2" -w '\n%{http_code}' "${BASE}/api/agents/$1")
    code="${out##*$'\n'}"
    echo "${out%$'\n'*}"
    echo "HTTP ${code}"
    [[ "$code" == 2* ]]
}

cmd="${1:-help}"; shift || true
case "$cmd" in
    agents)  get /api/agents ;;
    jobdesk) if [[ -n "${1:-}" ]]; then get "/api/agents/$1/jobdesk"; else get /api/jobdesk; fi ;;
    assign)
        [[ $# -ge 3 ]] || die 'pakai: assign <slug> <task_type> "<tugas>" [ruang]'
        if [[ -n "${4:-}" ]]; then body=$(json task "$3" task_type "$2" room "$4")
        else body=$(json task "$3" task_type "$2"); fi
        patch "$1" "$body" ;;
    status)
        [[ $# -eq 2 ]] || die 'pakai: status <slug> <status>'
        patch "$1" "$(json status "$2")" ;;
    move)
        [[ $# -eq 2 ]] || die 'pakai: move <slug> <ruang>'
        patch "$1" "$(json room "$2")" ;;
    done)
        [[ $# -eq 1 ]] || die 'pakai: done <slug>'
        patch "$1" "$(json task __null__ status idle)" ;;
    *) sed -n '2,13p' "$0" ;;
esac
