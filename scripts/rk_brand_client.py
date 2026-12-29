#!/usr/bin/env python3
"""Read RK Living CVI and check drafts; never sends or publishes content."""
import argparse
import json
import os
import sys
import urllib.error
import urllib.request

ENDPOINT = "https://www.renoveerikodu.ee/admin/brand-api"
ROLES = {"marketing", "email", "seo", "quotes", "social", "customer_service"}


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


def api(token, data=None):
    if not token.startswith("rkbcvi_") or len(token) != 71:
        raise ValueError("Configure RK_BRAND_TOKEN in the agent's secret environment.")
    req = urllib.request.Request(
        ENDPOINT,
        data=None if data is None else json.dumps(data, ensure_ascii=False).encode("utf-8"),
        headers={"Authorization": "Bearer " + token, "Content-Type": "application/json",
                 "Accept": "application/json", "User-Agent": "RK-Brand-Client/1"},
        method="GET" if data is None else "POST")
    try:
        with urllib.request.build_opener(NoRedirect).open(req, timeout=15) as result:
            payload = json.loads(result.read(4_000_000))
    except urllib.error.HTTPError as error:
        raise RuntimeError(f"Brand endpoint returned HTTP {error.code}; stop and refresh context if needed.") from None
    if not isinstance(payload, dict) or payload.get("tenant") != "rk-meistrid":
        raise RuntimeError("Unexpected brand tenant or response.")
    return payload


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--role", required=True, choices=sorted(ROLES))
    subs = parser.add_subparsers(dest="action", required=True)
    subs.add_parser("context")
    check = subs.add_parser("check")
    check.add_argument("--context", required=True, help="Local context JSON used when generating this draft.")
    check.add_argument("--draft", required=True, help="UTF-8 text or HTML draft.")
    args = parser.parse_args()
    token = os.environ.get("RK_BRAND_TOKEN", "")
    if args.action == "context":
        result = api(token)
        if result.get("role") != args.role:
            raise RuntimeError("Token does not belong to the requested role.")
    else:
        with open(args.context, encoding="utf-8") as file:
            context = json.load(file)
        if context.get("tenant") != "rk-meistrid" or context.get("role") != args.role:
            raise ValueError("Wrong saved context tenant or role.")
        with open(args.draft, "rb") as file:
            body = file.read(60001)
        if not body or len(body) > 60000:
            raise ValueError("Draft must contain 1–60000 bytes.")
        payload = {"revision": context["revision"], "content": body.decode("utf-8")}
        if args.role == "quotes":
            payload["pricing_snapshot"] = context["pricing"]["snapshot"]
        result = api(token, payload)
        if result.get("role") != args.role or result.get("revision") != context["revision"]:
            raise RuntimeError("Unexpected role or brand version; stop.")
    print(json.dumps(result, ensure_ascii=False, indent=2))
    if args.action == "check" and result.get("status") != "no_flags":
        return 3
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except (OSError, RuntimeError, ValueError, KeyError) as error:
        print(f"RK CVI: {error}", file=sys.stderr)
        sys.exit(2)
