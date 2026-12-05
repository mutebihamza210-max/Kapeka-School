const fs = require("fs");
const path = require("path");
const { spawn } = require("child_process");

const baseUrl = "https://altushost-swe.dl.sourceforge.net/project/xampp/XAMPP%20Windows/8.3.37/xampp-windows-x64-8.3.37-0-VC16-installer.exe";
const totalBytes = 199404331;
const chunkBytes = 8 * 1024 * 1024;
const concurrency = 4;
const root = __dirname;
const chunkCount = Math.ceil(totalBytes / chunkBytes);

function downloadChunk(index) {
  const start = index * chunkBytes;
  const end = Math.min(totalBytes - 1, start + chunkBytes - 1);
  const target = path.join(root, "xampp.part." + String(index).padStart(2, "0"));
  const args = [
    "-L", "--fail", "--silent", "--show-error",
    "--retry", "4", "--retry-delay", "1", "--max-time", "300",
    "--range", String(start) + "-" + String(end),
    "--output", target, baseUrl
  ];

  return new Promise((resolve, reject) => {
    const child = spawn("curl.exe", args, { stdio: ["ignore", "ignore", "inherit"] });
    child.on("error", reject);
    child.on("exit", code => {
      if (code !== 0) return reject(new Error("Chunk " + index + " failed with curl exit code " + code));
      const expected = end - start + 1;
      const actual = fs.statSync(target).size;
      if (actual !== expected) return reject(new Error("Chunk " + index + " had " + actual + " bytes; expected " + expected));
      resolve();
    });
  });
}

async function main() {
  for (let first = 0; first < chunkCount; first += concurrency) {
    const last = Math.min(chunkCount, first + concurrency);
    const batch = [];
    for (let index = first; index < last; index++) batch.push(downloadChunk(index));
    await Promise.all(batch);
    console.log("Downloaded chunks " + first + "–" + (last - 1) + " of " + chunkCount);
  }

  const output = path.join(root, "xampp-installer.exe");
  const fd = fs.openSync(output, "w");
  let written = 0;
  try {
    for (let index = 0; index < chunkCount; index++) {
      const chunkPath = path.join(root, "xampp.part." + String(index).padStart(2, "0"));
      const chunk = fs.readFileSync(chunkPath);
      fs.writeSync(fd, chunk, 0, chunk.length, written);
      written += chunk.length;
    }
  } finally {
    fs.closeSync(fd);
  }
  if (written !== totalBytes) throw new Error("Combined file size mismatch: " + written);
  console.log("Combined installer: " + output + " (" + written + " bytes)");
}
main().catch(error => {
  console.error(error.message);
  process.exitCode = 1;
});