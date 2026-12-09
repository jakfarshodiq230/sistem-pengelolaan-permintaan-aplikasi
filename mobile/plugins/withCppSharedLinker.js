const { withProjectBuildGradle } = require('expo/config-plugins');

/**
 * Ensures NDK 27+ C++ shared STL (-lc++_shared) is passed to CMake shared libraries
 * during LTO release linking on both Linux (EAS Build) and Windows local builds.
 */
module.exports = function withCppSharedLinker(config) {
  return withProjectBuildGradle(config, (modConfig) => {
    const contents = modConfig.modResults.contents;
    if (contents.includes('CMAKE_SHARED_LINKER_FLAGS=-lc++_shared')) {
      return modConfig;
    }

    const block = `
subprojects { subproject ->
  ["com.android.library", "com.android.application"].each { pluginId ->
    subproject.plugins.withId(pluginId) {
      subproject.android.defaultConfig.externalNativeBuild.cmake.arguments "-DCMAKE_SHARED_LINKER_FLAGS=-lc++_shared"
    }
  }
}
`;

    modConfig.modResults.contents = `${contents}\n${block}`;
    return modConfig;
  });
};
