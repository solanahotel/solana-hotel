supervisord -c /app/supervisor/supervisord.conf

cp /app/configuration/nitro-converter/configuration.json /app/nitro-converter/src/configuration.json
cd /app/nitro-converter; yarn install;

cp /app/configuration/nitro-react/public/* /app/nitro-react/public/
cd /app/nitro-react; yarn install;

# Re-apply Solana renderer patches (render-texture-pool freeze fix for furnished rooms,
# e.g. World Cup room 211). yarn install above reinstalls a pristine @nitrots/nitro-renderer
# from cache, wiping the hand-patches, so they MUST be re-overlaid before every build.
# Source of truth: /app/configuration/renderer-patches (persistent bind mount).
cp -rv /app/configuration/renderer-patches/* /app/nitro-react/node_modules/@nitrots/nitro-renderer/src/

# Build the production static client (served by http-server via the nitro-dev-server program).
yarn vite build --base=./

supervisorctl start swf-http-server
supervisorctl start assets-http-server
supervisorctl start nitro-dev-server

tail -f /dev/null
