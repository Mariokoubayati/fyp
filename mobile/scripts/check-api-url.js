// EAS runs this before every cloud build ("eas-build-pre-install" in package.json). It stops an installable
// build that has no real server address: that app would install fine and then never reach the server.
const url = process.env.EXPO_PUBLIC_API_URL ?? '';

if (!/^https:\/\/.+\/api\/v1$/.test(url)) {
  console.error(`EXPO_PUBLIC_API_URL must look like https://your-server/api/v1 (got "${url}"). See docs/DEPLOYMENT.md, part 5.`);
  process.exit(1);
}
