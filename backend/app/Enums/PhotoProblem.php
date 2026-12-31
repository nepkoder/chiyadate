<?php

namespace App\Enums;

/** Why the photo check stopped at a picture. The same words as Reason in photo-check/app/rules.py. */
enum PhotoProblem: string
{
    case Nudity = 'nudity';
    case NotAPhoto = 'not_a_photo';
    case NoFace = 'no_face';
    case ManyFaces = 'many_faces';
    case FaceSmall = 'face_small';
    case TooDark = 'too_dark';
    case Blurry = 'blurry';
    case NotStraight = 'not_straight';
    case NotTurned = 'not_turned';
    case DifferentPerson = 'different_person';
    case SamePicture = 'same_picture';

    /** For admins. */
    public function label(): string
    {
        return match ($this) {
            self::Nudity => 'Nudity',
            self::NotAPhoto => 'Drawing, not a photo',
            self::NoFace => 'No clear face',
            self::ManyFaces => 'More than one person',
            self::FaceSmall => 'Face too small',
            self::TooDark => 'Too dark',
            self::Blurry => 'Blurred',
            self::NotStraight => 'Did not look straight',
            self::NotTurned => 'Head not turned',
            self::DifferentPerson => 'Different person',
            self::SamePicture => 'Selfie is the photo itself',
        };
    }

    /** For the person who sent it: what to do better. */
    public function advice(): string
    {
        return __(match ($this) {
            self::Nudity => 'This photo is not allowed here. Please choose one where you are fully dressed.',
            self::NotAPhoto => 'Please use a real photo of yourself, not a drawing.',
            self::NoFace => 'We could not see your face. Please show it clearly, without sunglasses or a mask.',
            self::ManyFaces => 'Only you should be in the picture.',
            self::FaceSmall => 'Your face is too small. Please come closer.',
            self::TooDark => 'It is too dark. Please find a brighter place.',
            self::Blurry => 'The picture is blurred. Please hold the phone still.',
            self::NotStraight => 'Please look straight into the camera first.',
            self::NotTurned => 'Please turn your head a little more to the side.',
            self::DifferentPerson, self::SamePicture => 'Your face does not match your profile photo. Please use a recent photo of yourself.',
        });
    }
}
