#!/bin/bash

# Exit on error
set -e

# Define terminal colors for beautiful output
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BOLD='\033[1m'
NC='\033[0m' # No Color

echo -e "${BLUE}${BOLD}==================================================${NC}"
echo -e "${BLUE}${BOLD}          Koleksi-MG Public Server Starter        ${NC}"
echo -e "${BLUE}${BOLD}==================================================${NC}\n"

# Verify ngrok is installed
if ! command -v ngrok &> /dev/null; then
    echo -e "${RED}Error: ngrok is not installed or not in your PATH.${NC}"
    echo -e "${YELLOW}Please install it first (e.g., 'brew install ngrok') or make sure it is accessible.${NC}"
    exit 1
fi

# Step 1: Build frontend assets
echo -e "${GREEN}[1/3] Building frontend assets (Vite)...${NC}"
echo -e "${YELLOW}Note: Building static assets ensures they load correctly over the public ngrok link without running a separate dev server.${NC}"
npm run build

# Step 2: Start Laravel server
PORT=8000
echo -e "\n${GREEN}[2/3] Starting Laravel server on port $PORT in the background...${NC}"

# Start php artisan serve and capture PID
php artisan serve --port=$PORT > /dev/null 2>&1 &
LARAVEL_PID=$!

# Ensure cleanup on script exit (Ctrl+C, normal exit, or crash)
cleanup() {
    echo -e "\n\n${RED}Stopping background servers...${NC}"
    if ps -p $LARAVEL_PID > /dev/null; then
        kill $LARAVEL_PID
        echo -e "${YELLOW}- Stopped Laravel server (PID: $LARAVEL_PID)${NC}"
    fi
    echo -e "${GREEN}All systems stopped successfully. Goodbye!${NC}"
}
trap cleanup EXIT

# Wait a brief moment to make sure the server starts successfully
sleep 2

if ! ps -p $LARAVEL_PID > /dev/null; then
    echo -e "${RED}Failed to start Laravel server. Please check if port $PORT is already in use.${NC}"
    exit 1
fi

echo -e "${GREEN}Laravel server is running (PID: $LARAVEL_PID).${NC}"

# Step 3: Start Ngrok
echo -e "\n${GREEN}[3/3] Exposing local port $PORT to public via ngrok...${NC}"
echo -e "${YELLOW}Press [Ctrl + C] to terminate this session and stop the server.${NC}\n"

# Start ngrok
ngrok http $PORT
