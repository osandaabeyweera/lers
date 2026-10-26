#!/usr/bin/env bash
# Regenerates every figure for Chapter 01, then both .docx versions.
#   JAVA=/path/to/java PLANTUML=/path/to/plantuml.jar CHROME=/path/to/chrome ./render.sh
# - UML diagrams:   diagrams/*.puml           -> PlantUML
# - Architecture:   diagrams/02-architecture.html -> headless Chrome screenshot
# - Wireframes:     wireframes/build.py -> wf-*.html -> headless Chrome screenshots
set -euo pipefail
cd "$(dirname "$0")"
JAVA="${JAVA:-java}"; PLANTUML="${PLANTUML:-plantuml.jar}"
CHROME="${CHROME:-/c/Program Files/Google/Chrome/Application/chrome.exe}"
shot() { "$CHROME" --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=2 --window-size="$3" --screenshot="$2" "file:///$1" 2>&1 | tail -1; }

"$JAVA" -DPLANTUML_LIMIT_SIZE=8192 -jar "$PLANTUML" -charset UTF-8 -tpng ./*.puml
D=$(cygpath -m "$PWD"); shot "$D/02-architecture.html" "$D/02-architecture.png" 1150,1000

cd ../wireframes && python build.py >/dev/null
W=$(cygpath -m "$PWD"); for f in wf-*.html; do shot "$W/$f" "$W/${f%.html}.png" 1000,540; done

cd .. && node build-doc.js && node build-doc.js --embed
