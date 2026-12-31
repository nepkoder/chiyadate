"""Downloads the models once and checks that they are exactly the ones we tested. Needs only Python."""

import hashlib
import io
import sys
import urllib.request
import zipfile
from pathlib import Path

FOLDER = Path(__file__).resolve().parent.parent / "models"
OPEN_NSFW = "https://raw.githubusercontent.com/yahoo/open_nsfw/a4e13931465f4380742545932657eeea0a10aa48/nsfw_model/"
OPENCV = "https://media.githubusercontent.com/media/opencv/opencv_zoo/48b10fa505aeb51fbd127fc60a5c660040e823b7/models/"
MODELS = {
    "nsfw_mobilenet_v2.pb": (
        "https://github.com/GantMan/nsfw_model/releases/download/1.2.0/mobilenet_v2_140_224.1.zip#mobilenet_v2_140_224/frozen_graph.pb",
        "d194af6d2d3a98cd16c15934480f86c21148c8bc273d9ec79f3a2ff0e9efd54d",
    ),
    "open_nsfw.caffemodel": (OPEN_NSFW + "resnet_50_1by2_nsfw.caffemodel", "74b7c0374425c2b324f73b134f8a7254eab9bbddc9e452a22d934b8c17015ad2"),
    "open_nsfw.prototxt": (OPEN_NSFW + "deploy.prototxt", "a359e2d7b23abca938bb52580acf578c1b78870263fea814afa294fb4f315a4b"),
    "yunet.onnx": (
        OPENCV + "face_detection_yunet/face_detection_yunet_2023mar.onnx",
        "8f2383e4dd3cfbb4553ea8718107fc0423210dc964f9f4280604804ed2552fa4",
    ),
    "sface.onnx": (
        OPENCV + "face_recognition_sface/face_recognition_sface_2021dec.onnx",
        "0ba9fbfa01b5270c96627c4ef784da859931e02f04419c829e83484087c34e79",
    ),
}


def main() -> None:
    FOLDER.mkdir(exist_ok=True)
    for name, (address, digest) in MODELS.items():
        file = FOLDER / name
        if file.is_file() and hashlib.sha256(file.read_bytes()).hexdigest() == digest:
            print(f"{name}: already here")
            continue
        print(f"{name}: downloading")
        url, _, inside = address.partition("#")
        with urllib.request.urlopen(url, timeout=120) as answer:  # noqa: S310 - fixed https addresses
            data = answer.read()
        if inside:
            data = zipfile.ZipFile(io.BytesIO(data)).read(inside)
        if hashlib.sha256(data).hexdigest() != digest:
            sys.exit(f"{name}: this is not the file we tested. Nothing was saved.")
        file.write_bytes(data)
    print("All models are ready.")


if __name__ == "__main__":
    main()
