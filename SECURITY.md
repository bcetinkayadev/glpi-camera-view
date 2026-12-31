# Security

The public preview of Camera View is maintained on `main`. Historical imports and reconstructed patches are provided for comparison. Apply fixes to the current version and test in isolation before rollout.

Do not post production logs, authentication data, internal hostnames, user records, camera paths or inventory exports to issues. Use a private security advisory when enabled, or arrange a private channel with the maintainer first. Include the affected version, required privileges, expected behavior and a minimal example using synthetic data.

The gateway must enforce its own access policy. GLPI permissions only control the plugin. Keep the generated MediaMTX configuration and credentials on the media server. Configuration and channel mappings survive uninstall.
