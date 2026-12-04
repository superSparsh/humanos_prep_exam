"""Export selected anatomy meshes from Male Gen2 blend as individual GLBs."""

from __future__ import annotations

import sys
from pathlib import Path

import bpy

ZIDS = [
    "z0171_Humerus_right",
    "z0172_Clavicle_right",
    "z0168_Scapula_right",
    "z0089_Scaphoid_right",
    "z1460_Deltoid_right",
    "z0169_Radius_right",
    "z0170_Ulna_right",
    "z0087_Lunate_right",
]

OUT_DIR = Path("/Users/sparshthakur/Downloads/madvr-quiz/storage/app/private/anatomy")
OUT_DIR.mkdir(parents=True, exist_ok=True)


def export_object(name: str) -> Path:
    obj = bpy.data.objects.get(name)
    if obj is None:
        raise RuntimeError(f"Missing object: {name}")

    # Isolate selection
    bpy.ops.object.select_all(action="DESELECT")
    obj.hide_set(False)
    obj.hide_viewport = False
    obj.hide_render = False
    obj.select_set(True)
    bpy.context.view_layer.objects.active = obj

    out_path = OUT_DIR / f"{name}.glb"
    bpy.ops.export_scene.gltf(
        filepath=str(out_path),
        export_format="GLB",
        use_selection=True,
        export_apply=True,
        export_texcoords=True,
        export_normals=True,
        export_materials="EXPORT",
        export_image_format="AUTO",
        export_animations=False,
        export_skins=False,
        export_morph=False,
    )

    size = out_path.stat().st_size
    print(f"EXPORTED {name} -> {out_path} ({size} bytes)")
    return out_path


def main() -> None:
    print("EXPORT_START")
    for zid in ZIDS:
        export_object(zid)
    print("EXPORT_DONE")


if __name__ == "__main__":
    try:
        main()
    except Exception as exc:  # noqa: BLE001
        print(f"EXPORT_ERROR {exc}", file=sys.stderr)
        raise
