import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';
import * as ImagePicker from 'expo-image-picker';

/** Same as Listing::MAX_PHOTOS in the backend. */
export const MAX_PHOTOS = 4;

const MAX_SIDE = 1600;

/**
 * Lets the student pick photos and returns the addresses of small JPEG copies on the phone.
 * Shrinking here instead of on the server turns a 5 MB photo into about 300 KB before it is sent,
 * and iPhone photos (HEIC) into a format every phone can show. Empty when the student cancels.
 */
export async function pickPhotos(limit: number): Promise<string[]> {
  const result = await ImagePicker.launchImageLibraryAsync({
    mediaTypes: ['images'],
    allowsMultipleSelection: limit > 1,
    selectionLimit: limit,
  });

  if (result.canceled) return [];

  const photos: string[] = [];
  // One after the other: four full-size photos in memory at once can crash an older phone.
  for (const asset of result.assets.slice(0, limit)) {
    photos.push(await shrink(asset));
  }

  return photos;
}

async function shrink({ uri, width, height }: ImagePicker.ImagePickerAsset): Promise<string> {
  const context = ImageManipulator.manipulate(uri);

  if (Math.max(width, height) > MAX_SIDE) {
    context.resize(width >= height ? { width: MAX_SIDE } : { height: MAX_SIDE });
  }

  const image = await context.renderAsync();
  const saved = await image.saveAsync({ format: SaveFormat.JPEG, compress: 0.8 });

  return saved.uri;
}
