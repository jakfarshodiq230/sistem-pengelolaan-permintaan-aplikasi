const fs = require('fs');
const path = require('path');
const { withAndroidManifest, withDangerousMod } = require('expo/config-plugins');

/**
 * Adds Android Network Security Config trusting system CAs plus Let's Encrypt
 * YR1 / Root YR / ISRG Root X1 intermediates so OkHttp/fetch works reliably on
 * all Android versions even when cPanel Apache omits intermediate chains.
 */
module.exports = function withLetsEncryptTrust(config) {
  config = withDangerousMod(config, [
    'android',
    async (modConfig) => {
      const projectRoot = modConfig.modRequest.projectRoot;
      const resDir = path.join(modConfig.modRequest.platformProjectRoot, 'app', 'src', 'main', 'res');
      const rawDir = path.join(resDir, 'raw');
      const xmlDir = path.join(resDir, 'xml');

      fs.mkdirSync(rawDir, { recursive: true });
      fs.mkdirSync(xmlDir, { recursive: true });

      const sourcePem = path.join(projectRoot, 'plugins', 'certs', 'letsencrypt_ca.pem');
      const targetPem = path.join(rawDir, 'letsencrypt_ca.pem');
      fs.copyFileSync(sourcePem, targetPem);

      const nscXml = `<?xml version="1.0" encoding="utf-8"?>
<network-security-config>
  <base-config cleartextTrafficPermitted="true">
    <trust-anchors>
      <certificates src="system" />
      <certificates src="@raw/letsencrypt_ca" />
    </trust-anchors>
  </base-config>
</network-security-config>
`;
      fs.writeFileSync(path.join(xmlDir, 'network_security_config.xml'), nscXml, 'utf8');
      return modConfig;
    },
  ]);

  config = withAndroidManifest(config, (modConfig) => {
    const application = modConfig.modResults.manifest.application?.[0];
    if (application) {
      application.$['android:networkSecurityConfig'] = '@xml/network_security_config';
    }
    return modConfig;
  });

  return config;
};
